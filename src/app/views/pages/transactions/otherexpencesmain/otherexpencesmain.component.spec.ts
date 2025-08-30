import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OtherexpencesmainComponent } from './otherexpencesmain.component';

describe('OtherexpencesmainComponent', () => {
  let component: OtherexpencesmainComponent;
  let fixture: ComponentFixture<OtherexpencesmainComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ OtherexpencesmainComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(OtherexpencesmainComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
