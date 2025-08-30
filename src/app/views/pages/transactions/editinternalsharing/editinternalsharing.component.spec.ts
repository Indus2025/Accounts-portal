import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EditinternalsharingComponent } from './editinternalsharing.component';

describe('EditinternalsharingComponent', () => {
  let component: EditinternalsharingComponent;
  let fixture: ComponentFixture<EditinternalsharingComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ EditinternalsharingComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(EditinternalsharingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
