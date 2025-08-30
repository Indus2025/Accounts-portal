import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ConvertdealComponent } from './convertdeal.component';

describe('ConvertdealComponent', () => {
  let component: ConvertdealComponent;
  let fixture: ComponentFixture<ConvertdealComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ConvertdealComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ConvertdealComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
